<?
NameSpace WLib\System;

Class T_ThreadVars
{
  Var $Name     ='';
  Var $Cache    =[];
  Var $Overrides=[];
  Var $Parent   =Null;
  Var $Children =[];

  Static $Root       =Null;
  Static $MaxChildren=0;
  Static $Fibers     =[];

  Private Function __Construct(?Self $Parent=Null, String $Name='ThreadVars')
  {
    $this->Name=$Name;
    $this->Parent=$Parent;
    If($Parent)
    {
      $Id=Spl_Object_Id($this);
      $Parent->Children[$Id]=\WeakReference::Create($this);
      $Count=Count($Parent->Children);
      If($Count>Static::$MaxChildren)
        Static::$MaxChildren=$Count;
      If($Count>1)
        $Parent->_LogChildren($Count);
    }
  }

  Function __Destruct()
  {
    If($this->Parent)
    {
      UnSet($this->Parent->Children[Spl_Object_Id($this)]);
      $this->Parent=Null;
    }
  }

  // Process root structure, used outside fibers.
  Static Function Root():Self { Return Static::$Root ??= New Static(Null, 'Root'); }
  
  // Current context: the structure of the current fiber, or the root.
  Static Function Current():Self { Return Static::$Fibers[Static::Fiber_Id()] ?? Static::Root(); }

  Static Function Fiber_Id() { $Fiber=\Fiber::GetCurrent(); Return $Fiber? Spl_Object_Id($Fiber):0; }

  // Bind the current fiber to a new child structure.
  Static Function Fiber_Enter(?Self $Parent=Null, String $Name='Fiber'):Self { Return Static::$Fibers[Static::Fiber_Id()] ??= New Static($Parent?? Static::Root(), $Name); }

  Static Function Fiber_Leave():Void { UnSet(Static::$Fibers[Static::Fiber_Id()]); }

  // Nested current scope, restored by Pop.
  Static Function Push(String $Name='Scope'):Self
  {
    $Res=New Static(Static::Current(), $Name);
    Static::$Fibers[Static::Fiber_Id()]=$Res;
    Return $Res;
  }

  // Restore the context that was current before Push() created $Vars.
  Static Function Pop(Self $Vars):Void
  {
    $Id     =Static::Fiber_Id();
    $Current=Static::$Fibers[$Id] ?? Null;
    If($Current!==$Vars || $Vars->Children)
    {
      $Vars->_LogPopAnomaly($Current);
      ForEach(Array_Values($Vars->Children) As $Ref)
      {
        $Child=$Ref->Get();
        If($Child)
          $Child->DeInit();
      }
      $Vars->Children=[];
    }
    $Parent=$Vars->Parent;
    If($Parent && $Parent!==Static::Root())
      Static::$Fibers[$Id]=$Parent;
    Else
      UnSet(Static::$Fibers[$Id]);
  }

  Function CreateChild(String $Name='Child'):Self { Return New Static($this, $Name); }

  Function DeInit():Void
  {
    ForEach(Array_Values($this->Children) As $Ref)
    {
      $Child=$Ref->Get();
      If($Child)
        $Child->DeInit();
    }
    If($this->Parent)
      UnSet($this->Parent->Children[Spl_Object_Id($this)]);
    ForEach(Static::$Fibers As $Id=>$Vars)
      If($Vars===$this)
        UnSet(Static::$Fibers[$Id]);
    $this->Cache    =[];
    $this->Overrides=[];
    $this->Children =[];
    $this->Parent   =Null;
  }

  Function GetLabel():String { Return $this->Name.'#'.Spl_Object_Id($this); }

  Function GetPath(?Self $Vars=Null):String
  {
    $Vars??=$this;
    $Res=[];
    While($Vars)
    {
      Array_UnShift($Res, $Vars->GetLabel());
      $Vars=$Vars->Parent;
    }
    Return Implode('/', $Res);
  }

  Static Function Path(?Self $Vars=Null):String { Return ($Vars?? Static::Current())->GetPath(); }

  Function GetTree(String $Indent=''):String
  {
    $Res=$Indent.$this->GetLabel()."\n";
    ForEach($this->Children As $Ref)
    {
      $Child=$Ref->Get();
      If($Child)
        $Res.=$Child->GetTree($Indent.'  ');
    }
    Return $Res;
  }

  Static Function Tree(?Self $Vars=Null):String { Return ($Vars?? Static::Root())->GetTree(); }

  // Value by key in the current structure, Null when missing.
  Static Function Get(String $Key):Mixed { Return Static::Current()->GetValue($Key); }

  Static Function Init(String $Key, Mixed $Value):Mixed
  {
    // WARNING: the default is always stored in the root structure.
    // If the default factory depends on overrides of the current context
    // (for example a fiber-specific Loader), the created object can leak
    // into the root and other contexts. Accepted until fiber integration
    // is designed.
    $Res=Static::Current();
    Static::Root()->SetValue($Key, $Value);
    Return $Res->GetValue($Key);
  }

  Static Function Set(String $Key, Mixed $Value):Mixed
  {
    Return Static::Current()->SetValue($Key, $Value);
  }

  Function GetValue(String $Key):Mixed
  {
    $Found=False;
    $Res=$this->_Lookup($Key, $Found);
    If(!$Found)
      Return Null;
    Return $Res;
  }

  Protected Function _Lookup(String $Key, Bool &$Found):Mixed
  {
    If(Array_Key_Exists($Key, $this->Cache))
    {
      $Found=True;
      Return $this->Cache[$Key];
    }
    If(Array_Key_Exists($Key, $this->Overrides))
      $Res=$this->Overrides[$Key];
    ElseIf($this->Parent)
    {
      $Res=$this->Parent->_Lookup($Key, $Found);
      If(!$Found)
        Return Null;
    }
    Else
    {
      $Found=False;
      Return Null;
    }
    $this->Cache[$Key]=$Res;
    $Found=True;
    Return $Res;
  }

  Function SetValue(String $Key, Mixed $Value):Mixed
  {
    $this->Overrides[$Key]=$Value;
    If(Array_Key_Exists($Key, $this->Cache))
      $this->Cache[$Key]=$Value;
    $this->_Propagate($Key, $Value);
    Return $Value;
  }

  Function SaveValue(String $Key):Array
  {
    Return [
      $this->Overrides[$Key]?? Null,
      $this->Cache    [$Key]?? Null,
    ];
  }

  Function RestoreValue(String $Key, Array $State, Mixed $Value):Void
  {
    $this->SetValue($Key, $Value);
    If($State[0]!==Null)
      $this->Overrides[$Key]=$State[0];
    Else
      UnSet($this->Overrides[$Key]);
    If($State[1]!==Null)
      $this->Cache[$Key]=$State[1];
    Else
      UnSet($this->Cache[$Key]);
  }

  Protected Function _Propagate(String $Key, Mixed $Value):Void
  {
    ForEach($this->Children As $Id=>$Ref)
    {
      $Child=$Ref->Get();
      If(!$Child)
      {
        UnSet($this->Children[$Id]);
        Continue;
      }
      If(Array_Key_Exists($Key, $Child->Overrides))
        Continue;
      If(Array_Key_Exists($Key, $Child->Cache))
        $Child->Cache[$Key]=$Value;
      $Child->_Propagate($Key, $Value);
    }
  }

  Protected Function _LogChildren(Int $Count):Void
  {
    $Loader=Static::Root()->GetValue(\WLib\Object\C_Loader::class);
    If($Loader)
      $Loader->Log('Warning', 'ThreadVars: ', $Count, ' children in ', $this->GetPath());
  }

  Protected Function _LogPopAnomaly(?Self $Current):Void
  {
    $Loader=Static::Root()->GetValue(\WLib\Object\C_Loader::class);
    If(!$Loader)
      Return;
    $Current??=Static::Root();
    $Loader->Log('Warning',
      'ThreadVars: Pop ', $this->GetPath(),
      ' but current is ', $Current->GetPath(),
      ', children: ', Count($this->Children), "\n",
      $this->GetTree()
    );
  }

  Function InitValue(String $Key, Mixed $Value):Mixed
  {
    // WARNING: the default is always stored in the root structure.
    // See Static Init() for the context leak caveat.
    Static::Root()->SetValue($Key, $Value);
    Return $this->GetValue($Key);
  }
}
?>
