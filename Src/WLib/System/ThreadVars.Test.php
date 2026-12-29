<?
  $this->Load_Class('/UnitTest/Case');
  $this->Load_Type('/System/ThreadVars');

  Use \WLib\System\T_ThreadVars As ThreadVars;

  Class Test_System_ThreadVars Extends C_UnitTest_Case
  {
    Function TestLookupCache()
    {
      $Top  =ThreadVars::Current()->CreateChild();
      $Child=$Top->CreateChild();
      $Grand=$Child->CreateChild();
      $Key  ='key';

      $Top->SetValue($Key, 'root');

      $this->AssertSame('root', $Child->GetValue($Key), 'child gets root override');
      $this->AssertTrue(Array_Key_Exists($Key, $Child->Cache), 'child caches inherited value');
      $this->AssertTrue(Array_Key_Exists($Key, $Top->Cache), 'root caches own override on Get');
      $this->AssertFalse(Array_Key_Exists($Key, $Grand->Cache), 'grandchild is not touched yet');

      $this->AssertSame('root', $Grand->GetValue($Key), 'grandchild walks to root');
      $this->AssertTrue(Array_Key_Exists($Key, $Grand->Cache), 'grandchild caches inherited value');
      $this->AssertTrue(Array_Key_Exists($Key, $Child->Cache), 'child is cached on the path');

      $Child->SetValue($Key, 'child');
      $this->AssertSame('child', $Child->GetValue($Key), 'local override wins');
      $this->AssertSame('root', $Top->GetValue($Key), 'root keeps its own value');
    }

    Function TestInit()
    {
      $Root =ThreadVars::Root();
      $Key  =UniqId('Test/ThreadVars/Init/');
      $Child=ThreadVars::Current()->CreateChild();
      $Grand=$Child->CreateChild();

      $this->AssertSame('default', $Child->InitValue($Key, 'default'), 'Init returns value');
      $this->AssertSame('default', $Root->Overrides[$Key], 'default is stored in root override');
      $this->AssertSame('default', $Root->Cache[$Key], 'root cache is filled by Get');
      $this->AssertSame('default', $Child->Cache[$Key], 'child cache is filled by Get');
      $this->AssertFalse(Array_Key_Exists($Key, $Grand->Cache), 'other node is not touched');
      $this->AssertSame('default', $Grand->GetValue($Key), 'grandchild reads root default');

      $Key2  =UniqId('Test/ThreadVars/InitPath/');
      $Child2=ThreadVars::Current()->CreateChild();
      $Grand2=$Child2->CreateChild();

      $Child2->SetValue($Key2, 'child');
      $this->AssertSame('child', $Grand2->InitValue($Key2, 'default'), 'path override wins over root default');
      $this->AssertSame('default', $Root->Overrides[$Key2], 'default still stored in root');
      $this->AssertSame('child', $Grand2->Cache[$Key2], 'grandchild caches path override');
      $this->AssertSame('child', $Child2->Cache[$Key2], 'child caches its override');
    }

    Function TestSetPropagation()
    {
      $Top    =ThreadVars::Current()->CreateChild();
      $Mid    =$Top->CreateChild();
      $Leaf   =$Mid->CreateChild();
      $Sibling=$Top->CreateChild();

      $Top->SetValue('k', 'v1');
      $this->AssertSame('v1', $Leaf->GetValue('k'), 'leaf gets root value');
      $this->AssertSame('v1', $Sibling->GetValue('k'), 'sibling gets root value');

      UnSet($Mid->Cache['k']);
      $Top->SetValue('k', 'v2');
      $this->AssertSame('v2', $Leaf->Cache['k'], 'leaf cache is updated through a non-cached node');
      $this->AssertSame('v2', $Sibling->Cache['k'], 'sibling cache is updated');
      $this->AssertSame('v2', $Mid->GetValue('k'), 'intermediate node can read new value');

      $Top2  =ThreadVars::Current()->CreateChild();
      $Child2=$Top2->CreateChild();
      $Top2->SetValue('k', 'root');
      $Child2->GetValue('k');
      $Child2->SetValue('k', 'child');
      $this->AssertSame('child', $Child2->Cache['k'], 'own cache is updated on Set');
      $this->AssertSame('root', $Top2->Cache['k'], 'root cache is not changed by child Set');
    }

    Function TestSetOverrideBarrier()
    {
      $Top=ThreadVars::Current()->CreateChild();
      $A  =$Top->CreateChild();
      $A1 =$A->CreateChild();
      $B  =$Top->CreateChild();
      $B1 =$B->CreateChild();

      $Top->SetValue('k', 'root');
      $A->GetValue('k');
      $A1->GetValue('k');
      $B->GetValue('k');
      $B1->GetValue('k');

      $A->SetValue('k', 'a');
      $this->AssertSame('a', $A->Cache['k'], 'override node cache is updated');
      $this->AssertSame('a', $A1->Cache['k'], 'descendant of override node is updated');

      $Top->SetValue('k', 'root2');
      $this->AssertSame('a', $A->Cache['k'], 'override branch is not changed');
      $this->AssertSame('a', $A1->Cache['k'], 'deeper override branch is not changed');
      $this->AssertSame('root2', $B->Cache['k'], 'other branch is updated');
      $this->AssertSame('root2', $B1->Cache['k'], 'other branch descendant is updated');
    }

    Function TestMissing()
    {
      $Top  =ThreadVars::Current()->CreateChild();
      $Child=$Top->CreateChild();

      $this->AssertNull($Child->GetValue('missing'), 'missing key returns Null');
      $this->AssertFalse(Array_Key_Exists('missing', $Child->Cache), 'missing key is not cached in child');
      $this->AssertFalse(Array_Key_Exists('missing', $Top->Cache), 'missing key is not cached in root');
      $this->AssertFalse(Array_Key_Exists('missing', $Top->Overrides), 'missing key is not stored in root');

      $Top->SetValue('null', Null);
      $this->AssertNull($Child->GetValue('null'), 'stored Null is returned');
      $this->AssertTrue(Array_Key_Exists('null', $Child->Cache), 'stored Null is cached in child');
      $this->AssertTrue(Array_Key_Exists('null', $Top->Cache), 'stored Null is cached in root');

      $Key=UniqId('Test/ThreadVars/Missing/');
      $this->AssertNull(ThreadVars::Get($Key), 'static Get returns Null for missing key');
      $this->AssertFalse(Array_Key_Exists($Key, ThreadVars::Root()->Cache), 'static Get does not cache missing key');
    }

    Function TestLazyGetter()
    {
      $Key  =UniqId('Test/ThreadVars/Lazy/');
      $Calls=0;
      $Get  =Static Function() Use ($Key, &$Calls)
      {
        Return ThreadVars::Get($Key)
          ?? ThreadVars::Init($Key, (Static Function() Use (&$Calls)
          {
            $Calls++;
            Return 'created';
          })());
      };

      $this->AssertSame('created', $Get(), 'first Get creates default');
      $this->AssertSame('created', $Get(), 'second Get uses stored value');
      $this->AssertSame(1, $Calls, 'default factory is called once');
      $this->AssertTrue(Array_Key_Exists($Key, ThreadVars::Root()->Overrides), 'default is stored in root override');
    }

    Function TestFiber()
    {
      $Key=UniqId('Test/ThreadVars/Fiber/');
      $Parent=ThreadVars::Current();
      ThreadVars::Set($Key, 'root');

      $Fiber=New \Fiber(Static Function() Use ($Key, $Parent)
      {
        $Vars=ThreadVars::Fiber_Enter($Parent);
        If(ThreadVars::Current()!==$Vars)
          Return 'current mismatch';
        $First=ThreadVars::Get($Key);
        $Vars->SetValue($Key, 'fiber');
        \Fiber::Suspend();
        $After=ThreadVars::Get($Key);
        $Current=ThreadVars::Current()===$Vars;
        ThreadVars::Fiber_Leave();
        Return [$First, $After, $Current];
      });

      $Fiber->Start();
      $this->AssertSame('root', ThreadVars::Get($Key), 'fiber override does not leak to root');
      ThreadVars::Set($Key, 'root2');
      $Fiber->Resume();
      $this->AssertSame(['root', 'fiber', True], $Fiber->GetReturn(), 'fiber lookup uses its own structure');
      $this->AssertFalse(IsSet(ThreadVars::$Fibers[Spl_Object_Id($Fiber)]), 'fiber structure is removed on leave');

      $Key2=UniqId('Test/ThreadVars/FiberParent/');
      $Parent2=ThreadVars::Current();
      ThreadVars::Set($Key2, 'v1');
      $Fiber2=New \Fiber(Static Function() Use ($Key2, $Parent2)
      {
        ThreadVars::Fiber_Enter($Parent2);
        $First=ThreadVars::Get($Key2);
        \Fiber::Suspend();
        $Second=ThreadVars::Get($Key2);
        ThreadVars::Fiber_Leave();
        Return [$First, $Second];
      });
      $Fiber2->Start();
      ThreadVars::Set($Key2, 'v2');
      $Fiber2->Resume();
      $this->AssertSame(['v1', 'v2'], $Fiber2->GetReturn(), 'root Set updates fiber cache');

      $Key3 =UniqId('Test/ThreadVars/FiberLazy/');
      $Parent3=ThreadVars::Current();
      $Calls=0;
      $Fiber3=New \Fiber(Static Function() Use ($Key3, $Parent3, &$Calls)
      {
        ThreadVars::Fiber_Enter($Parent3);
        $First=ThreadVars::Get($Key3)
          ?? ThreadVars::Init($Key3, (Static Function() Use (&$Calls)
          {
            $Calls++;
            Return 'created';
          })());
        $Second=ThreadVars::Get($Key3)
          ?? ThreadVars::Init($Key3, 'second');
        $Res=[$First, $Second, Array_Key_Exists($Key3, ThreadVars::Root()->Overrides)];
        ThreadVars::Fiber_Leave();
        Return $Res;
      });
      $Fiber3->Start();
      $this->AssertSame(['created', 'created', True], $Fiber3->GetReturn(), 'lazy default from fiber is stored in root');
      $this->AssertSame(1, $Calls, 'lazy default from fiber is created once');
    }

    Function TestWeakChildren()
    {
      $Root =ThreadVars::Current()->CreateChild();
      $Child=$Root->CreateChild();
      $Id   =Spl_Object_Id($Child);
      $this->AssertSame(1, Count($Root->Children), 'parent sees child');
      $this->AssertTrue($Root->Children[$Id] InstanceOf \WeakReference, 'child is referenced weakly');
      UnSet($Child);
      \GC_Collect_Cycles();
      $this->AssertSame(0, Count($Root->Children), 'child is removed from parent on destruction');
    }

    Function TestChildrenStats()
    {
      $Root=ThreadVars::Current()->CreateChild();
      $A   =$Root->CreateChild();
      $B   =$Root->CreateChild();
      $C   =$Root->CreateChild();
      $this->AssertSame(3, Count($Root->Children), 'all children are tracked');
      $this->AssertTrue(ThreadVars::$MaxChildren>=3, 'maximum children count is tracked');
      UnSet($A, $B, $C);
      $this->AssertSame(0, Count($Root->Children), 'all children are removed from parent on destruction');
    }

    Function TestNamesPathTree()
    {
      $Root=ThreadVars::Root();
      $Base=ThreadVars::Current()->CreateChild('Base');
      $A   =$Base->CreateChild('A');
      $B   =$A->CreateChild('B');
      $Path=Implode('/', [
        $Root->GetLabel(),
        ThreadVars::Current()->GetLabel(),
        $Base->GetLabel(),
        $A->GetLabel(),
        $B->GetLabel(),
      ]);
      $this->AssertSame($Path, $B->GetPath(), 'path includes all ancestors');
      $this->AssertSame($Path, $A->GetPath($B), 'path to another structure');
      $this->AssertSame($Path, ThreadVars::Path($B), 'static path');
      $Tree=$Base->GetLabel()."\n  ".$A->GetLabel()."\n    ".$B->GetLabel()."\n";
      $this->AssertSame($Tree, $Base->GetTree(), 'tree lists children with indent');
    }

    Function TestDeInit()
    {
      $Base =ThreadVars::Current()->CreateChild('Base');
      $Child=$Base->CreateChild('Child');
      $Grand=$Child->CreateChild('Grand');
      $Base->SetValue('k', 'v');
      $Grand->GetValue('k');
      $this->AssertTrue(Array_Key_Exists('k', $Grand->Cache), 'grandchild has cached value before DeInit');
      $Child->DeInit();
      $this->AssertFalse(IsSet($Base->Children[Spl_Object_Id($Child)]), 'child is detached from parent');
      $this->AssertFalse(IsSet($Child->Parent), 'child has no parent after DeInit');
      $this->AssertSame([], $Child->Cache, 'child cache is cleared');
      $this->AssertSame([], $Grand->Cache, 'grandchild cache is cleared');
      $this->AssertFalse(IsSet($Grand->Parent), 'grandchild has no parent after DeInit');
      $this->AssertFalse(Array_Key_Exists(Spl_Object_Id($Grand), $Child->Children), 'grandchild is removed from child');
    }

    Function TestPopAnomaly()
    {
      $Before=ThreadVars::Current();
      $A     =ThreadVars::Push('A');
      $B     =ThreadVars::Push('B');
      $B->SetValue('b', 'v');
      ThreadVars::Pop($A);
      $this->AssertSame($Before, ThreadVars::Current(), 'Pop restores saved parent');
      $this->AssertFalse(IsSet($B->Parent), 'unexpected child is deinitialized');
      $this->AssertFalse(Array_Key_Exists('b', $B->Overrides), 'unexpected child overrides are cleared');
      $this->AssertSame(0, Count($A->Children), 'unexpected children are removed');
    }

    Function TestRunContext()
    {
      $Loader=$this->Object_GetLoader();
      $Before=ThreadVars::Current();
      $Case  =New Class
      {
        Var $Vars;
        Function Test_Inner()
        {
          $this->Vars=ThreadVars::Current();
          ThreadVars::Push();
        }
      };
      $Ctx=$Loader->Create_Object('/UnitTest/Context');
      $Ctx->RunTest($Case);
      $this->AssertTrue($Case->Vars InstanceOf ThreadVars, 'test creates a thread vars structure');
      $this->AssertSame('Test', $Case->Vars->Name, 'test context has a name');
      $this->AssertTrue($Case->Vars!==$Before, 'test context is a child structure');
      $this->AssertSame($Before, $Case->Vars->Parent, 'test context parent is previous structure');
      $this->AssertSame(0, Count($Case->Vars->Children), 'unexpected child contexts are deinitialized');
      $this->AssertSame($Before, ThreadVars::Current(), 'previous structure is restored after test');
      $Ctx->Dispose();
    }

    Function TestStaticGetters()
    {
      $Loader=$this->Object_GetLoader();
      $Root  =ThreadVars::Root();
      $LoggerKey=\WLib\Log\Logger::class;
      $AssertKey=\WLib\UnitTest\C_Assert::class;

      $this->AssertSame($Loader, \WLib\Object\C_Loader::Get(), 'loader static getter');
      $RootLogger=\WLib\Log\Logger::Get();
      $RootAssert=\WLib\UnitTest\C_Assert::Get();
      $this->AssertSame($Loader->GetLogger(), $RootLogger, 'logger static getter');
      $this->AssertSame($RootAssert, \WLib\UnitTest\C_Assert::Get(), 'assert static getter is singleton');
      $this->AssertSame($RootLogger, $Root->GetValue($LoggerKey), 'logger is cached in root');
      $this->AssertSame($RootAssert, $Root->GetValue($AssertKey), 'assert is cached in root');

      $OtherLogger=$Loader->Create_Object('/Log/Logger/List', ['Disabled'=>True]);
      $OtherAssert=$Loader->Create_Object('/UnitTest/Assert');
      $Parent=ThreadVars::Current();
      $Fiber=New \Fiber(Static Function() Use ($LoggerKey, $AssertKey, $OtherLogger, $OtherAssert, $Parent)
      {
        $Vars=ThreadVars::Fiber_Enter($Parent);
        $Vars->SetValue($LoggerKey, $OtherLogger);
        $Vars->SetValue($AssertKey, $OtherAssert);
        \Fiber::Suspend();
        $Res=[
          \WLib\Log\Logger::Get()===$OtherLogger,
          \WLib\UnitTest\C_Assert::Get()===$OtherAssert,
        ];
        ThreadVars::Fiber_Leave();
        Return $Res;
      });
      $Fiber->Start();
      $this->AssertSame($RootLogger, \WLib\Log\Logger::Get(), 'fiber logger override does not leak');
      $this->AssertSame($RootAssert, \WLib\UnitTest\C_Assert::Get(), 'fiber assert override does not leak');
      $Fiber->Resume();
      $this->AssertSame([True, True], $Fiber->GetReturn(), 'fiber gets overridden static objects');
      $OtherAssert->Dispose();
      $OtherLogger->Dispose();
    }

  }
?>
