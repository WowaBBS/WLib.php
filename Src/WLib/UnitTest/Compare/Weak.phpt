<?
NameSpace WLib\UnitTest\Compare;
  $Loader->Load_Type('/UnitTest/Compare');

//****************************************************************
// Weak proxy to another comparer. T_Weak does not keep the target
// alive; when the target is collected, a comparison reports a
// difference. ByType/ByField/ByPath delegate while the target exists.
// Get() caches one proxy per comparer in a static WeakMap; the key is
// weak, so the cache does not keep comparers alive either.

Class T_Weak Extends \WLib\UnitTest\T_Compare
{
  Static $Cache=Null; // WeakMap: comparer => T_Weak

  Var $Ref=Null; // WeakReference to a T_Compare

  Static Function Get(\WLib\UnitTest\T_Compare $Comparer):Self
  {
    Self::$Cache??=New \WeakMap();
    Return Self::$Cache[$Comparer]??=New Self(['Comparer'=>$Comparer]);
  }

  Function __Construct(Array $Args=[])
  {
    If(($Comparer=$Args['Comparer']?? Null) InstanceOf \WLib\UnitTest\T_Compare)
      $this->Ref=\WeakReference::Create($Comparer);
  }

  Function _Diff($Expected, $Actual, String $Path, Array &$Seen, T_Root $Root):T_Diff
  {
    $Cmp=$this->Ref?->Get();
    If(!$Cmp)
      Return T_Diff::Make($Path, $Expected, $Actual, 'weak comparer is gone');
    Return $Cmp->_Compare($Expected, $Actual, $Path, $Seen, $Root);
  }

  Function ByType(String $Type):\WLib\UnitTest\T_Compare
  {
    Return $this->Ref?->Get()?->ByType($Type)?? $this;
  }

  Function ByField(String $Name):\WLib\UnitTest\T_Compare
  {
    Return $this->Ref?->Get()?->ByField($Name)?? $this;
  }
}
